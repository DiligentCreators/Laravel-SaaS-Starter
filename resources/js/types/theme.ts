export type ThemeContrast = {
    ratio: number;
    passes: boolean;
    foreground: string;
    adjusted: boolean;
};

export type ThemeModeTokens = {
    primary: string;
    accent: string;
    canvas: string;
    sidebar: string;
    primaryForeground: string;
    primaryHover: string;
    contrast: ThemeContrast;
};

export type StoredTheme = {
    preset: string;
    light: {
        primary: string;
        accent: string;
        canvas: string;
        sidebar: string;
    };
    dark: {
        primary: string;
        accent: string;
        canvas: string;
        sidebar: string;
    };
};

export type SharedTheme = {
    source: 'central' | 'workspace';
    preset: string;
    allowWorkspaceOverride: boolean;
    light: ThemeModeTokens;
    dark: ThemeModeTokens;
    stored: StoredTheme;
    css: string;
};

export type ThemePresetOption = {
    value: string;
    label: string;
    primary: string;
    light: StoredTheme['light'];
    dark: StoredTheme['dark'];
};
