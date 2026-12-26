import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/input-error';

type FormBinding = {
    action: string;
    method: 'get' | 'post';
};

export function BrandAssetField({
    id,
    label,
    description,
    previewUrl,
    upload,
    remove,
    accept = 'image/png,image/jpeg,image/webp,image/x-icon,.ico',
    disabled = false,
}: {
    id: string;
    label: string;
    description: string;
    previewUrl?: string | null;
    upload: FormBinding;
    remove?: FormBinding;
    accept?: string;
    disabled?: boolean;
}) {
    return (
        <div className="flex flex-col gap-3 rounded-lg border p-4">
            <div>
                <Label htmlFor={id}>{label}</Label>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            <div className="flex items-center gap-3">
                {previewUrl ? (
                    <img
                        src={previewUrl}
                        alt=""
                        className="size-12 rounded-md border object-contain"
                    />
                ) : (
                    <div className="flex size-12 items-center justify-center rounded-md border bg-muted text-xs text-muted-foreground">
                        None
                    </div>
                )}
                <Form
                    action={upload.action}
                    method={upload.method}
                    encType="multipart/form-data"
                    className="flex flex-1 flex-col gap-2"
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => (
                        <>
                            <Input
                                id={id}
                                name="file"
                                type="file"
                                accept={accept}
                                disabled={disabled || processing}
                            />
                            <InputError message={errors.file} />
                            <div className="flex gap-2">
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={disabled || processing}
                                >
                                    {previewUrl ? 'Replace' : 'Upload'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
            {previewUrl && remove ? (
                <Form
                    action={remove.action}
                    method={remove.method}
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            size="sm"
                            variant="outline"
                            disabled={disabled || processing}
                        >
                            Remove
                        </Button>
                    )}
                </Form>
            ) : null}
        </div>
    );
}
