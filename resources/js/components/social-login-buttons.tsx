import { Button } from '@/components/ui/button';
import { redirect } from '@/routes/socialite';

type Props = {
    providers?: string[];
};

const labels: Record<string, string> = {
    google: 'Continue with Google',
    github: 'Continue with GitHub',
};

export function SocialLoginButtons({ providers = [] }: Props) {
    if (providers.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3">
            {providers.map((provider) => (
                <Button
                    key={provider}
                    variant="outline"
                    className="w-full"
                    asChild
                >
                    <a href={redirect.url(provider)}>
                        {labels[provider] ?? `Continue with ${provider}`}
                    </a>
                </Button>
            ))}
            <div className="relative text-center text-sm text-muted-foreground">
                <span className="relative z-10 bg-background px-2">or</span>
                <span className="absolute inset-x-0 top-1/2 border-t" />
            </div>
        </div>
    );
}
