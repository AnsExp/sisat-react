import type { ImgHTMLAttributes } from 'react';

/**
 * TEMPORARY: company logo from public/logo.jpeg for the catalog screenshots.
 * Replace it with the SVG logo and restore the previous version of this file.
 */
export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/logo.jpeg"
            alt=""
            {...props}
            className={`aspect-square rounded-full object-contain ${className ?? ''}`}
        />
    );
}
