import { HTMLAttributes } from 'react';

export default function AppLogoIcon({
    src = '/images/logo-black.svg',
    alt = 'SurpriseMoi Logo',
    ...props
}: HTMLAttributes<HTMLImageElement>) {
    return <img {...props} src={src} alt={alt} />;
}
