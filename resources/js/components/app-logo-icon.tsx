import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
            <rect width="32" height="32" rx="8" fill="currentColor" />
            <path
                d="M8 10.5h16v2.2H8V10.5Zm0 4.4h11.5v2.2H8v-2.2Zm0 4.4h16v2.2H8v-2.2Z"
                fill="#fff"
            />
        </svg>
    );
}
