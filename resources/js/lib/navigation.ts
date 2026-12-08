import { BookOpen, House } from 'lucide-react';
import { home } from '@/routes';
import { index as lessons } from '@/routes/lessons';
import type { NavItem } from '@/types';

/**
 * The sidebar navigation: only sections that exist. Each phase appends its
 * own item when its pages ship (Practice, Exams, Progress, Review).
 */
export const navigation: NavItem[] = [
    {
        title: 'nav.home',
        href: home(),
        icon: House,
    },
    {
        title: 'nav.lessons',
        href: lessons(),
        icon: BookOpen,
        matchNested: true,
    },
];
