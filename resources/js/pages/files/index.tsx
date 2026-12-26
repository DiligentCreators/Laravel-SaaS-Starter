import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, download, index, store } from '@/routes/files';

type StoredFile = {
    id: number;
    name: string;
    size: number;
    createdAt: string | null;
};

type Props = {
    files: StoredFile[];
};

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    return `${(bytes / 1024).toFixed(1)} KB`;
}

export default function FilesIndex({ files }: Props) {
    const { currentTeam } = usePage().props;
    const teamSlug = currentTeam?.slug ?? '';

    return (
        <>
            <Head title="Files" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Files"
                    description="Upload private files for the current team"
                />

                <Form
                    {...store.form(teamSlug)}
                    className="flex max-w-xl flex-col gap-4 rounded-lg border p-4"
                    resetOnSuccess
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="file">File</Label>
                                <Input
                                    id="file"
                                    name="file"
                                    type="file"
                                    required
                                />
                                <InputError message={errors.file} />
                            </div>
                            <div>
                                <Button disabled={processing}>
                                    Upload file
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="space-y-3">
                    {files.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No files have been uploaded for this team.
                        </p>
                    ) : (
                        files.map((file) => (
                            <div
                                key={file.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div>
                                    <div className="font-medium">
                                        {file.name}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {formatSize(file.size)}
                                    </div>
                                </div>
                                <div className="flex gap-2">
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={download.url([
                                                teamSlug,
                                                file.id,
                                            ])}
                                        >
                                            Download
                                        </a>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.delete(
                                                destroy.url([
                                                    teamSlug,
                                                    file.id,
                                                ]),
                                            )
                                        }
                                    >
                                        Delete
                                    </Button>
                                </div>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

FilesIndex.layout = () => ({
    breadcrumbs: [
        {
            title: 'Files',
            href: index(),
        },
    ],
});
