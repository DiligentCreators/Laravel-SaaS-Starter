import { useState } from 'react';
import { Switch } from '@/components/ui/switch';

export function SettingSwitch({
    id,
    name,
    defaultChecked,
    disabled = false,
    label,
    description,
}: {
    id: string;
    name: string;
    defaultChecked: boolean;
    disabled?: boolean;
    label: string;
    description?: string;
}) {
    const [checked, setChecked] = useState(defaultChecked);

    return (
        <div className="flex items-start justify-between gap-3 rounded-lg border p-3">
            <input type="hidden" name={name} value={checked ? '1' : '0'} />
            <span>
                <span className="font-medium">{label}</span>
                {description ? (
                    <span className="block text-sm text-muted-foreground">
                        {description}
                    </span>
                ) : null}
            </span>
            <Switch
                id={id}
                checked={checked}
                disabled={disabled}
                onCheckedChange={setChecked}
                aria-label={label}
            />
        </div>
    );
}
