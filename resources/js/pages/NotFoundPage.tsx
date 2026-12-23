import { Link } from 'react-router';
import { PageHeading } from '@/components/PageHeading';
import { Button } from '@/components/ui/Button';

export function NotFoundPage() {
    return (
        <>
            <PageHeading title="This page does not exist">
                The address may be mistyped, or the page has moved.
            </PageHeading>
            <Button asChild className="mt-6">
                <Link to="/">Go to your documents</Link>
            </Button>
        </>
    );
}
