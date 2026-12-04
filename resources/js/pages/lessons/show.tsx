import { Head } from '@inertiajs/react';
import type { LessonShowProps } from '@/types';

// Replaced by the full lesson page in the last commit of this change.
export default function LessonShow({ lesson }: LessonShowProps) {
    return (
        <>
            <Head title={lesson.title} />
            <h1>{lesson.title}</h1>
        </>
    );
}
