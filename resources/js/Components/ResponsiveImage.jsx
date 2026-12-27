import { usePage } from '@inertiajs/react';

import manifest from '../generated/responsive-images.json';

const rasterExtension = /\.(webp|png|jpe?g)$/i;

const normalizeSrc = (src) => {
    if (!src || /^(https?:)?\/\//.test(src) || src.startsWith('data:')) {
        return null;
    }

    return src.startsWith('/') ? src.slice(1) : src;
};

const derivativePath = (path, width) => path.replace(rasterExtension, `-${width}w.webp`);

/**
 * Resolve a committed/public image to intrinsic dimensions plus a WebP srcset.
 * Unknown or newly-uploaded files fall back to their original URL unchanged.
 */
export function responsiveImage(src, sizes = '100vw', runtimeManifest = {}) {
    const path = normalizeSrc(src);
    if (!path) {
        return { src };
    }

    const entry = runtimeManifest[path] ?? manifest[path];
    if (!entry) {
        return { src: `/${path}` };
    }

    const [width, height, variants] = entry;
    const srcSet = variants.length
        ? [
            ...variants.map((variantWidth) => `/${derivativePath(path, variantWidth)} ${variantWidth}w`),
            `/${path} ${width}w`,
        ].join(', ')
        : undefined;

    return {
        src: `/${path}`,
        width,
        height,
        srcSet,
        sizes: srcSet ? sizes : undefined,
    };
}

/**
 * Drop-in <img> replacement. Width/height attributes always describe the
 * intrinsic asset (for aspect-ratio reservation); CSS remains responsible
 * for the rendered size.
 */
export default function ResponsiveImage({ src, sizes = '100vw', width, height, decoding = 'async', ...props }) {
    const { responsiveImages = {} } = usePage().props;
    const image = responsiveImage(src, sizes, responsiveImages);

    return (
        <img
            src={image.src}
            width={width ?? image.width}
            height={height ?? image.height}
            srcSet={image.srcSet}
            sizes={image.sizes}
            decoding={decoding}
            {...props}
        />
    );
}
