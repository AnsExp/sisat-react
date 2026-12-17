import { useRef } from 'react';
import { Head } from '@inertiajs/react';
import WELCOME_1 from '@/pages/welcome/welcome_1';
import WELCOME_2 from '@/pages/welcome/welcome_2';
import WELCOME_3 from '@/pages/welcome/welcome_3';
import WELCOME_4 from '@/pages/welcome/welcome_4';
import WELCOME_5 from '@/pages/welcome/welcome_5';
import WELCOME_6 from '@/pages/welcome/welcome_6';

const WELCOME_PAGES = [
    WELCOME_1,
    WELCOME_2,
    WELCOME_3,
    WELCOME_4,
    WELCOME_5,
    WELCOME_6,
];

/**
 * Proposal 5 — "Editorial": a large headline on the left and the hero image
 * in a rounded frame on the right, with three floating labels of what the
 * system covers.
 */
export default function Welcome() {
    const selectedIndexRef = useRef(
        Math.floor(Math.random() * WELCOME_PAGES.length)
    );

    const SelectedWelcome = WELCOME_PAGES[selectedIndexRef.current];

    return (
        <>
            <Head title="Bienvenido" />
            <SelectedWelcome />
        </>
    );
}