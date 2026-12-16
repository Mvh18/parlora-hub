import { BookOpen, House, ListChecks } from 'lucide-react';
import { home } from '@/routes';
import { index as lessons } from '@/routes/lessons';
import { index as practice } from '@/routes/practice';
import type { NavItem } from '@/types';

/** A lesson page: `/lessons/a1.u01.l01`. */
const lessonPage = /^\/lessons\/[^/]+$/;

/** A lesson's practice page: `/lessons/a1.u01.l01/practice`. */
const lessonPracticePage = /^\/lessons\/[^/]+\/practice$/;

/**
 * The sidebar navigation: only sections that exist. Each phase appends its
 * own item when its pages ship (Exams, Progress, Review). A lesson's
 * practice page belongs to Practice, not to Lessons.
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
        match: (path) => path === lessons().url || lessonPage.test(path),
    },
    {
        title: 'nav.practice',
        href: practice(),
        icon: ListChecks,
        match: (path) =>
            path === practice().url || lessonPracticePage.test(path),
    },
];
