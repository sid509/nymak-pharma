import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import ResponsiveImage, { responsiveImage } from '../../resources/js/Components/ResponsiveImage';

describe('ResponsiveImage', () => {
    it('builds a capped WebP srcset with intrinsic dimensions', () => {
        const image = responsiveImage('images/brand/nymak-logo.png', '186px');

        expect(image.width).toBe(1600);
        expect(image.height).toBe(481);
        expect(image.srcSet).toContain('/images/brand/nymak-logo-320w.webp 320w');
        expect(image.srcSet).toContain('/images/brand/nymak-logo-640w.webp 640w');
        expect(image.srcSet).toContain('/images/brand/nymak-logo.png 1600w');
        expect(image.sizes).toBe('186px');
    });

    it('does not upscale or invent derivatives for small unknown assets', () => {
        expect(responsiveImage('images/about/early-consignment.jpg').srcSet).toBeUndefined();
        expect(responsiveImage('images/not-in-manifest.webp').src).toBe('/images/not-in-manifest.webp');
    });

    it('uses upload-time metadata for images added after the frontend build', () => {
        const uploaded = {
            'images/products/new-upload-Ab12Cd.webp': [1200, 800, [320, 640, 960]],
        };
        const image = responsiveImage('images/products/new-upload-Ab12Cd.webp', '300px', uploaded);

        expect(image.width).toBe(1200);
        expect(image.height).toBe(800);
        expect(image.srcSet).toContain('/images/products/new-upload-Ab12Cd-320w.webp 320w');
        expect(image.srcSet).toContain('/images/products/new-upload-Ab12Cd.webp 1200w');
    });

    it('renders as a drop-in image with the resolved responsive attributes', () => {
        render(<ResponsiveImage src="/images/brand/nymak-logo.png" alt="Nymak Pharma" sizes="186px" />);

        const image = screen.getByRole('img', { name: 'Nymak Pharma' });
        expect(image).toHaveAttribute('width', '1600');
        expect(image).toHaveAttribute('height', '481');
        expect(image).toHaveAttribute('srcset', expect.stringContaining('nymak-logo-320w.webp 320w'));
        expect(image).toHaveAttribute('sizes', '186px');
    });
});
