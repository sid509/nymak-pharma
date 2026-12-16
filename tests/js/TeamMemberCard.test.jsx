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
    socials: {},
};

describe('TeamMemberCard social links', () => {
    it('renders member-specific social profile links', () => {
        render(<TeamMemberCard m={{ ...member, socials: { linkedin: 'https://www.linkedin.com/in/maya-shah' } }} />);

        expect(screen.getByRole('link', { name: 'Maya Shah on linkedin' }))
            .toHaveAttribute('href', 'https://www.linkedin.com/in/maya-shah');
    });

    it('hides social icons when the member has no profile URLs', () => {
        render(<TeamMemberCard m={member} />);

        expect(screen.queryByRole('link', { name: /Maya Shah on/ })).not.toBeInTheDocument();
    });
});
