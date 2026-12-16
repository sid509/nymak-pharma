import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import TeamMemberCard from '../../resources/js/Components/TeamMemberCard';

const member = {
    name: 'Maya Shah',
    slug: 'maya-shah',
    role: 'Director',
    photo: null,
    excerpt: null,
    has_page: false,
};

describe('TeamMemberCard', () => {
    it('does not render social links even when legacy member data contains URLs', () => {
        render(<TeamMemberCard m={{ ...member, socials: { linkedin: 'https://www.linkedin.com/in/maya-shah' } }} />);

        expect(screen.queryByRole('link', { name: /Maya Shah on/ })).not.toBeInTheDocument();
    });

    it('renders the designation directly under the member name', () => {
        render(<TeamMemberCard m={{ ...member, excerpt: 'Leads export operations across regulated markets.' }} />);

        const name = screen.getByText('Maya Shah');
        const role = screen.getByText('Director');
        const excerpt = screen.getByText('Leads export operations across regulated markets.');

        expect(name.compareDocumentPosition(role) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
        expect(role.compareDocumentPosition(excerpt) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
    });
});
