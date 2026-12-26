type Option = {
    value: string;
    label: string;
};

const descriptions: Record<string, string> = {
    log: 'Write messages to the application log for local development.',
    smtp: 'Send through any SMTP server you operate or rent.',
    postmark: 'Send transactional mail with a Postmark server token.',
    mailgun: 'Send through a Mailgun domain in the US or EU region.',
    ses: 'Send through Amazon SES with an access key and region.',
};

export function MailerCards({
    name = 'mailer',
    value,
    onChange,
    options,
}: {
    name?: string;
    value: string;
    onChange: (value: string) => void;
    options: Option[];
}) {
    return (
        <fieldset className="grid gap-3 sm:grid-cols-2">
            <legend className="sr-only">Mail provider</legend>
            {options.map((option) => {
                const selected = value === option.value;

                return (
                    <label
                        key={option.value}
                        className={`cursor-pointer rounded-lg border p-3 ${
                            selected ? 'border-primary bg-primary-soft/40' : ''
                        }`}
                    >
                        <input
                            type="radio"
                            name={name}
                            value={option.value}
                            checked={selected}
                            onChange={() => onChange(option.value)}
                            className="sr-only"
                        />
                        <div className="font-medium">{option.label}</div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {descriptions[option.value] ??
                                'Use this provider for outgoing mail.'}
                        </p>
                    </label>
                );
            })}
        </fieldset>
    );
}
