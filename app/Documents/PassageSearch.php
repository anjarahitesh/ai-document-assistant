<?php

namespace App\Documents;

use App\Models\Document;
use App\Models\Passage;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Embeddings;

/**
 * Finds passages in two ways at once: by meaning (embeddings: "ill" finds "sick leave") and by words
 * (full text: names, numbers, codes). Reciprocal rank fusion joins both lists, so a passage that is
 * high in either one comes up, and a passage that is in both comes first.
 */
final class PassageSearch
{
    private const int CANDIDATES_PER_LIST = 20;

    /** The usual constant of reciprocal rank fusion: how quickly a lower place loses weight. */
    private const int RANK_CONSTANT = 60;

    public function __construct(
        private readonly int $limit,
        private readonly int $dimensions,
    ) {}

    /** @return list<Passage> Best first. */
    public function search(Document $document, string $query): array
    {
        $embedding = Embeddings::for([$query])->dimensions($this->dimensions)->cache()->generate()->embeddings[0];

        $scores = DB::select(<<<'SQL'
            WITH by_meaning AS (
                SELECT id, row_number() OVER (ORDER BY embedding <=> :embedding::vector) AS place
                FROM passages
                WHERE document_id = :meaning_document
                ORDER BY place
                LIMIT :meaning_limit
            ),
            wanted AS (
                -- Any of the words may match; the ranking prefers passages with more of them.
                SELECT replace(plainto_tsquery('english', :query)::text, '&', '|')::tsquery AS words
            ),
            by_words AS (
                SELECT id, row_number() OVER (ORDER BY ts_rank_cd(passages.words, wanted.words) DESC, id) AS place
                FROM passages, wanted
                WHERE document_id = :words_document AND passages.words @@ wanted.words
                ORDER BY place
                LIMIT :words_limit
            )
            SELECT id, coalesce(1.0 / (:constant_meaning + by_meaning.place), 0) + coalesce(1.0 / (:constant_words + by_words.place), 0) AS score
            FROM by_meaning FULL JOIN by_words USING (id)
            ORDER BY score DESC, id
            LIMIT :total_limit
            SQL, [
            'embedding' => json_encode($embedding, JSON_THROW_ON_ERROR),
            'query' => $query,
            'meaning_document' => $document->id,
            'words_document' => $document->id,
            'meaning_limit' => self::CANDIDATES_PER_LIST,
            'words_limit' => self::CANDIDATES_PER_LIST,
            'constant_meaning' => self::RANK_CONSTANT,
            'constant_words' => self::RANK_CONSTANT,
            'total_limit' => $this->limit,
        ]);

        $ids = array_column($scores, 'id');
        $passages = Passage::findMany($ids, ['id', 'page_number', 'heading', 'text', 'boxes'])->keyBy('id');

        return array_map(fn (int $id): Passage => $passages[$id], $ids);
    }
}
