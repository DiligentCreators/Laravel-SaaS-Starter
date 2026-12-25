import PublicLayout from '@/layouts/public-layout';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <PublicLayout compact>
            <div className="mx-auto flex w-full max-w-md flex-col gap-6 py-6">
                <div className="space-y-2 text-center">
                    <h1 className="text-xl font-semibold">{title}</h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
                <div className="rounded-xl border bg-card p-8">{children}</div>
            </div>
        </PublicLayout>
    );
}
