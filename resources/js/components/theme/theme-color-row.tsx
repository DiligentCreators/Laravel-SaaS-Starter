import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function ThemeColorRow({
    id,
    name,
    label,
    value,
    onChange,
    error,
    disabled = false,
}: {
    id: string;
    name?: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    disabled?: boolean;
}) {
    const swatch = /^#[0-9a-fA-F]{6}$/.test(value) ? value : '#df163e';

    return (
        <div className="grid gap-1">
            <div className="flex items-center gap-3">
                <Label htmlFor={id} className="w-20 shrink-0">
                    {label}
                </Label>
                <input
                    aria-label={`${label} swatch`}
                    type="color"
                    value={swatch}
                    disabled={disabled}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-8 w-8 cursor-pointer rounded border bg-transparent p-0"
                />
                <Input
                    id={id}
                    name={name}
                    value={value}
                    disabled={disabled}
                    onChange={(event) => onChange(event.target.value)}
                    className="font-mono"
                />
            </div>
            <InputError message={error} />
        </div>
    );
}
