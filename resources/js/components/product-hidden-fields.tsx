type ProductSettings = {
    product_name: string;
    central_prefix: string;
    identification: string;
    central_domain: string;
    domain_verification_prefix: string;
    modules: Record<string, boolean>;
    support_address: string | null;
    sms_driver: string;
    sms_from: string | null;
    google_client_id: string | null;
    google_redirect_uri: string | null;
    github_client_id: string | null;
    github_redirect_uri: string | null;
    cashier_currency: string;
    reverb_app_id: string | null;
    reverb_app_key: string | null;
    reverb_host: string | null;
    reverb_port: number | null;
    reverb_scheme: string | null;
    demo_enabled: boolean;
};

export function ProductHiddenFields({
    settings,
    omit = [],
}: {
    settings: ProductSettings;
    omit?: string[];
}) {
    const skip = new Set(omit);

    return (
        <>
            {!skip.has('product_name') ? (
                <input
                    type="hidden"
                    name="product_name"
                    value={settings.product_name}
                />
            ) : null}
            {!skip.has('central_prefix') ? (
                <input
                    type="hidden"
                    name="central_prefix"
                    value={settings.central_prefix}
                />
            ) : null}
            {!skip.has('identification') ? (
                <input
                    type="hidden"
                    name="identification"
                    value={settings.identification}
                />
            ) : null}
            {!skip.has('central_domain') ? (
                <input
                    type="hidden"
                    name="central_domain"
                    value={settings.central_domain}
                />
            ) : null}
            {!skip.has('domain_verification_prefix') ? (
                <input
                    type="hidden"
                    name="domain_verification_prefix"
                    value={settings.domain_verification_prefix}
                />
            ) : null}
            {!skip.has('modules')
                ? Object.entries(settings.modules).map(([key, enabled]) => (
                      <input
                          key={key}
                          type="hidden"
                          name={`modules[${key}]`}
                          value={enabled ? '1' : '0'}
                      />
                  ))
                : null}
            {!skip.has('support_address') ? (
                <input
                    type="hidden"
                    name="support_address"
                    value={settings.support_address ?? ''}
                />
            ) : null}
            {!skip.has('sms_driver') ? (
                <input
                    type="hidden"
                    name="sms_driver"
                    value={settings.sms_driver}
                />
            ) : null}
            {!skip.has('sms_from') ? (
                <input
                    type="hidden"
                    name="sms_from"
                    value={settings.sms_from ?? ''}
                />
            ) : null}
            {!skip.has('google_client_id') ? (
                <input
                    type="hidden"
                    name="google_client_id"
                    value={settings.google_client_id ?? ''}
                />
            ) : null}
            {!skip.has('google_redirect_uri') ? (
                <input
                    type="hidden"
                    name="google_redirect_uri"
                    value={settings.google_redirect_uri ?? ''}
                />
            ) : null}
            {!skip.has('github_client_id') ? (
                <input
                    type="hidden"
                    name="github_client_id"
                    value={settings.github_client_id ?? ''}
                />
            ) : null}
            {!skip.has('github_redirect_uri') ? (
                <input
                    type="hidden"
                    name="github_redirect_uri"
                    value={settings.github_redirect_uri ?? ''}
                />
            ) : null}
            {!skip.has('cashier_currency') ? (
                <input
                    type="hidden"
                    name="cashier_currency"
                    value={settings.cashier_currency}
                />
            ) : null}
            {!skip.has('reverb_app_id') ? (
                <input
                    type="hidden"
                    name="reverb_app_id"
                    value={settings.reverb_app_id ?? ''}
                />
            ) : null}
            {!skip.has('reverb_app_key') ? (
                <input
                    type="hidden"
                    name="reverb_app_key"
                    value={settings.reverb_app_key ?? ''}
                />
            ) : null}
            {!skip.has('reverb_host') ? (
                <input
                    type="hidden"
                    name="reverb_host"
                    value={settings.reverb_host ?? ''}
                />
            ) : null}
            {!skip.has('reverb_port') ? (
                <input
                    type="hidden"
                    name="reverb_port"
                    value={settings.reverb_port ?? 8080}
                />
            ) : null}
            {!skip.has('reverb_scheme') ? (
                <input
                    type="hidden"
                    name="reverb_scheme"
                    value={settings.reverb_scheme ?? 'http'}
                />
            ) : null}
            {!skip.has('demo_enabled') ? (
                <input
                    type="hidden"
                    name="demo_enabled"
                    value={settings.demo_enabled ? '1' : '0'}
                />
            ) : null}
        </>
    );
}
