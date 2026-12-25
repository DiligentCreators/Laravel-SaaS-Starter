export type ProductModules = {
    billing: boolean;
    branches: boolean;
    files: boolean;
    notifications: boolean;
    audit: boolean;
    api: boolean;
    platform: boolean;
    domains: boolean;
    socialite: boolean;
    sms: boolean;
    support: boolean;
    realtime: boolean;
};

export type Product = {
    name: string;
    vendor: string;
    identification: 'path' | 'path_prefixed' | 'subdomain' | 'custom';
    centralDomain: string;
    centralPrefix: string;
    centralUrl: string;
    modules: ProductModules;
    socialProviders: string[];
};
