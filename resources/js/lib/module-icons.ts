import {
    Bell,
    Building2,
    CreditCard,
    Files,
    GitBranch,
    Globe,
    LifeBuoy,
    Mail,
    Puzzle,
    Radio,
    Settings,
    Shield,
    type LucideIcon,
} from 'lucide-react';

const ICONS: Record<string, LucideIcon> = {
    platform: Shield,
    billing: CreditCard,
    audit: Shield,
    files: Files,
    branches: GitBranch,
    support: LifeBuoy,
    notifications: Bell,
    domains: Globe,
    api: Radio,
    sms: Mail,
    socialite: Building2,
    realtime: Radio,
    settings: Settings,
    core: Building2,
};

export function moduleIcon(key: string | null | undefined): LucideIcon {
    if (!key) {
        return Puzzle;
    }

    return ICONS[key] ?? Puzzle;
}
