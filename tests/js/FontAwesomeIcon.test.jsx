import { render } from '@testing-library/react';
import { faArrowRight } from '@fortawesome/free-solid-svg-icons';
import { describe, expect, it } from 'vitest';
import FontAwesomeIcon from '../../resources/js/Components/FontAwesomeIcon';

describe('FontAwesomeIcon', () => {
    it('renders a lightweight svg with the Font Awesome sizing contract', () => {
        const { container } = render(<FontAwesomeIcon icon={faArrowRight} style={{ fontSize: 16 }} className="text-brand-700" />);
        const svg = container.querySelector('svg');

        expect(svg).toHaveAttribute('viewBox', '0 0 512 512');
        expect(svg).toHaveAttribute('aria-hidden', 'true');
        expect(svg).toHaveStyle({ height: '1em', width: '1.25em', fontSize: '16px' });
        expect(svg.querySelector('path')).toHaveAttribute('d', faArrowRight.icon[4]);
    });
});
