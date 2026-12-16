import type { ImgHTMLAttributes } from 'react';
import LogoColor from '../../../public/logo-color.svg';
import LogoWhite from '../../../public/logo-white.svg';

/**
 * TEMPORARY: company logo from public/logo.jpeg for the catalog screenshots.
 * Replace it with the SVG logo and restore the previous version of this file.
 */
export default function AppLogoIcon({
    className,
    width = 30,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <>
            <img
                src={LogoColor}
                width={width}
                alt="Logo"
                className="dark:hidden"
                {...props}
            />
            <img
                src={LogoWhite}
                width={width}
                alt="Logo"
                className="hidden dark:block"
                {...props}
            />
        </>
    );
}
