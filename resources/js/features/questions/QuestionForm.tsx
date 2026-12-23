import { ArrowUp } from 'lucide-react';
import { useState, type SubmitEvent } from 'react';
import { Button } from '@/components/ui/Button';

const MAX_LENGTH = 500;

interface QuestionFormProps {
    isDisabled: boolean;
    onAsk: (question: string) => void;
}

export function QuestionForm({ isDisabled, onAsk }: QuestionFormProps) {
    const [question, setQuestion] = useState('');

    const submit = (event?: SubmitEvent) => {
        event?.preventDefault();

        if (question.trim() && !isDisabled) {
            onAsk(question.trim());
            setQuestion('');
        }
    };

    return (
        <form onSubmit={submit} className="flex items-end gap-2 border-t border-line p-3 sm:p-4">
            <label className="min-w-0 flex-1">
                <span className="sr-only">Your question</span>
                <textarea
                    value={question}
                    rows={1}
                    maxLength={MAX_LENGTH}
                    placeholder="Ask about this document"
                    onChange={(event) => setQuestion(event.target.value)}
                    onKeyDown={(event) => {
                        // Enter sends; Shift + Enter makes a new line. Not while a word is being composed (Japanese, Gujarati).
                        if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing) {
                            event.preventDefault();
                            submit();
                        }
                    }}
                    className="block field-sizing-content max-h-40 min-h-11 w-full resize-none rounded-xl border border-line bg-surface px-3.5 py-2.5 hover:border-ink/40"
                />
            </label>
            <Button
                type="submit"
                disabled={isDisabled || !question.trim()}
                aria-label="Ask"
                className="size-11 rounded-xl px-0"
            >
                <ArrowUp aria-hidden="true" />
            </Button>
        </form>
    );
}
