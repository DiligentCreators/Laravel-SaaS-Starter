import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatAbsoluteTime } from '@/lib/relative-time';
import { destroy, index, store } from '@/routes/api-tokens';

type Token = {
    id: number;
    name: string;
    abilities: string[];
    lastUsedAt: string | null;
    expiresAt: string | null;
};

type Ability = {
    value: string;
    label: string;
};

type Props = {
    tokens: Token[];
    abilities: Ability[];
    plainTextToken: string | null;
    tokenLifetimeDays: number;
};

export default function ApiTokens({
    tokens,
    abilities,
    plainTextToken,
    tokenLifetimeDays,
}: Props) {
    const [selectedAbilities, setSelectedAbilities] = useState<string[]>(
        abilities.map((ability) => ability.value),
    );

    const toggleAbility = (value: string, checked: boolean) => {
        setSelectedAbilities((current) =>
            checked
                ? [...current, value]
                : current.filter((ability) => ability !== value),
        );
    };

    return (
        <>
            <Head title="API tokens" />

            <h1 className="sr-only">API tokens</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="API tokens"
                    description={`Create tokens for the versioned API. New tokens expire after ${tokenLifetimeDays} days.`}
                />

                {plainTextToken ? (
                    <div className="space-y-2 rounded-lg border p-4">
                        <p className="text-sm font-medium">
                            Copy this token now. It will not be shown again.
                        </p>
                        <code className="block rounded-md bg-muted px-3 py-2 text-sm break-all">
                            {plainTextToken}
                        </code>
                    </div>
                ) : null}

                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="space-y-6"
                    onSuccess={() =>
                        setSelectedAbilities(
                            abilities.map((ability) => ability.value),
                        )
                    }
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="token_name">Token name</Label>
                                <Input
                                    id="token_name"
                                    name="token_name"
                                    required
                                    placeholder="CI deploy"
                                />
                                <InputError message={errors.token_name} />
                            </div>

                            <div className="grid gap-3">
                                <Label>Abilities</Label>
                                {abilities.map((ability) => {
                                    const checked = selectedAbilities.includes(
                                        ability.value,
                                    );

                                    return (
                                        <label
                                            key={ability.value}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <Checkbox
                                                checked={checked}
                                                onCheckedChange={(value) =>
                                                    toggleAbility(
                                                        ability.value,
                                                        value === true,
                                                    )
                                                }
                                            />
                                            {checked ? (
                                                <input
                                                    type="hidden"
                                                    name="abilities[]"
                                                    value={ability.value}
                                                />
                                            ) : null}
                                            <span>{ability.label}</span>
                                        </label>
                                    );
                                })}
                                <InputError message={errors.abilities} />
                            </div>

                            <Button disabled={processing}>Create token</Button>
                        </>
                    )}
                </Form>

                <div className="space-y-3">
                    {tokens.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No API tokens have been created yet.
                        </p>
                    ) : (
                        tokens.map((token) => (
                            <div
                                key={token.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div className="space-y-2">
                                    <div className="font-medium">
                                        {token.name}
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        {token.abilities.map((ability) => (
                                            <Badge
                                                key={ability}
                                                variant="secondary"
                                            >
                                                {ability}
                                            </Badge>
                                        ))}
                                    </div>
                                    <div className="text-sm text-muted-foreground">
                                        {token.expiresAt
                                            ? `Expires ${formatAbsoluteTime(token.expiresAt)}`
                                            : 'Does not expire'}
                                    </div>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.delete(destroy.url(token.id))
                                    }
                                >
                                    Revoke
                                </Button>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

ApiTokens.layout = () => ({
    breadcrumbs: [
        {
            title: 'API tokens',
            href: index(),
        },
    ],
});
