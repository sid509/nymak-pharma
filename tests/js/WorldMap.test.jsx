import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import WorldMap, { placeMarkets } from '../../resources/js/Components/WorldMap';
import { countryName, numericId } from '../../resources/js/data/countries';

const markets = [
    { name: 'Sierra Leone', slug: 'sierra-leone', iso_code: 'SL', region: 'West Africa', description: 'Freetown office.', featured: true, pin_type: 'presence', latitude: null, longitude: null, products: [] },
    { name: 'Nigeria', slug: 'nigeria', iso_code: 'NG', region: 'West Africa', description: null, featured: true, pin_type: 'partner', latitude: null, longitude: null, products: [] },
    { name: 'Kenya', slug: 'kenya', iso_code: 'ke', region: 'East Africa', description: null, featured: false, pin_type: 'ethical', latitude: null, longitude: null, products: [] },
    { name: 'South Pacific Islands', slug: 'south-pacific', iso_code: null, region: 'Oceania', description: 'First export region.', featured: false, pin_type: 'partner', latitude: -17.7, longitude: 178.0, products: [] },
];

describe('countries lookup', () => {
    it('maps alpha-2 codes to atlas ids case-insensitively', () => {
        expect(numericId('NG')).toBe('566');
        expect(numericId('ng')).toBe('566');
        expect(numericId('SL')).toBe('694');
        expect(numericId(null)).toBeNull();
        expect(numericId('XX')).toBeNull();
        expect(countryName('LR')).toBe('Liberia');
    });
});

describe('placeMarkets', () => {
    it('resolves ISO markets to a country + geo centroid, and coordinate markets to their point', () => {
        const placed = placeMarkets(markets);
        const sl = placed.find((m) => m.slug === 'sierra-leone');
        const sp = placed.find((m) => m.slug === 'south-pacific');

        expect(sl.countryId).toBe('694');
        expect(sl.point).toHaveLength(2); // Sierra Leone centroid, ≈ [-11.8, 8.5]
        expect(sl.point[0]).toBeGreaterThan(-14);
        expect(sl.point[0]).toBeLessThan(-8);
        expect(sp.countryId).toBeNull();
        expect(sp.point).toEqual([178, -17.7]);
    });

    it('explicit coordinates override the country centroid', () => {
        const [a] = placeMarkets([{ ...markets[1] }]);
        const [b] = placeMarkets([{ ...markets[1], latitude: 0, longitude: 0 }]);
        expect(a.point).not.toEqual(b.point);
        expect(b.point).toEqual([0, 0]);
        expect(b.countryId).toBe('566');
    });
});

describe('WorldMap pinboard', () => {
    const pinByName = (container, name) => [...container.querySelectorAll('.map-pins .ppin')]
        .find((pin) => pin.querySelector('title')?.textContent === name);

    it('renders a static pin for every market, wherever it sits on the board', () => {
        const { container } = render(<WorldMap markets={markets} />);
        // Flat board - no hemisphere hiding: every pinned market is present,
        // including coordinate-only regions like the South Pacific. The wall-map
        // pins are intentionally non-interactive; the region list below the map
        // is the accessible market list.
        expect(container.querySelectorAll('.map-pins .ppin')).toHaveLength(4);
        expect(pinByName(container, 'Nigeria')).not.toBeUndefined();
        expect(pinByName(container, 'Sierra Leone')).not.toBeUndefined();
        expect(pinByName(container, 'Kenya')).not.toBeUndefined();
        expect(pinByName(container, 'South Pacific Islands')).not.toBeUndefined();
        expect(screen.queryByRole('button', { name: /Nigeria/ })).toBeNull();
    });

    it('colours each pin by its pin_type', () => {
        const { container } = render(<WorldMap markets={markets} />);
        expect(pinByName(container, 'Sierra Leone').classList.contains('ppin-presence')).toBe(true);
        expect(pinByName(container, 'Nigeria').classList.contains('ppin-partner')).toBe(true);
        expect(pinByName(container, 'Kenya').classList.contains('ppin-ethical')).toBe(true);
    });

    it('falls back to a partner pin when pin_type is missing or unknown', () => {
        const { container } = render(<WorldMap markets={[{ ...markets[1], pin_type: undefined }, { ...markets[2], pin_type: 'bogus' }]} />);
        expect(container.querySelectorAll('.map-pins .ppin-partner').length).toBe(2);
    });

    it('draws office pins without duplicating a market in the same country', () => {
        const offices = [
            { name: 'Mundra HQ', city: 'Mundra', country_code: 'IN', latitude: 22.74, longitude: 69.72 },
            { name: 'Freetown Office', city: 'Freetown', country_code: 'SL', latitude: 8.49, longitude: -13.23 },
        ];
        const { container } = render(<WorldMap markets={markets} offices={offices} />);
        const titles = [...container.querySelectorAll('.ppin title')].map((title) => title.textContent);
        expect(titles).toContain('Mundra HQ');
        expect(titles).not.toContain('Freetown Office');
    });

    it('names the hovered market in a tooltip', () => {
        const { container } = render(<WorldMap markets={markets} />);
        const pin = pinByName(container, 'Sierra Leone');
        expect(screen.queryByRole('tooltip')).toBeNull();
        fireEvent.mouseEnter(pin.querySelector('.ppin-hit'), { clientX: 100, clientY: 100 });
        expect(screen.getByRole('tooltip')).toHaveTextContent('Sierra Leone');
        fireEvent.mouseLeave(pin.querySelector('.ppin-hit'));
        expect(screen.queryByRole('tooltip')).toBeNull();
    });
});
