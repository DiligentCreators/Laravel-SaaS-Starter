import type { ThemePresetOption } from '@/types/theme';

export function PresetSwatches({
    presets,
    value,
    onSelect,
    disabled = false,
}: {
    presets: ThemePresetOption[];
    value: string;
    onSelect: (preset: ThemePresetOption) => void;
    disabled?: boolean;
}) {
    return (
        <div className="flex flex-wrap gap-2">
            {presets.map((preset) => {
                const selected = value === preset.value;

                return (
                    <button
                        key={preset.value}
                        type="button"
                        disabled={disabled}
                        onClick={() => onSelect(preset)}
                        className={`flex items-center gap-2 rounded-lg border px-2.5 py-1.5 text-sm ${
                            selected
                                ? 'border-primary bg-primary/5'
                                : 'hover:bg-muted'
                        } ${disabled ? 'cursor-not-allowed opacity-50' : ''}`}
                    >
                        <span
                            className="size-5 rounded-md border"
                            style={{ backgroundColor: preset.primary }}
                        />
                        {preset.label}
                    </button>
                );
            })}
        </div>
    );
}
