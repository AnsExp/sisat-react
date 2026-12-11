import { Head, Link, router, usePage } from '@inertiajs/react';
import { House, LogOut, Settings } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { home, logout } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';

type ForbiddenProps = {
    message?: string;
};

/**
 * Page shown for every 403, for example to a user without an assigned
 * company. It has no layout, because the user cannot open the system pages.
 */
export default function Forbidden({ message }: ForbiddenProps) {
    const { auth, name } = usePage().props;
    const isSignedIn = !!auth?.user;

    return (
        <>
            <Head title="Acceso restringido" />
            <div className="flex min-h-svh flex-col items-center justify-center bg-background p-6">
                <div className="flex w-full max-w-md flex-col items-center gap-8 text-center">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 font-medium"
                    >
                        <AppLogoIcon className="size-8 fill-current text-foreground" />
                        <span className="sr-only">{name}</span>
                    </Link>

                    <div className="flex flex-col items-center gap-4">
                        <span
                            aria-hidden
                            className="text-8xl font-bold tracking-tight text-muted-foreground/20 tabular-nums select-none"
                        >
                            403
                        </span>
                        <h1 className="text-2xl font-semibold">
                            Acceso restringido
                        </h1>
                        <p className="text-muted-foreground">
                            {message ||
                                'No tienes permiso para ver esta página.'}
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row">
                        {isSignedIn ? (
                            <>
                                <Button variant="outline" asChild>
                                    <Link href={profileEdit()}>
                                        <Settings />
                                        Mi cuenta
                                    </Link>
                                </Button>
                                <Button asChild>
                                    <Link
                                        href={logout()}
                                        as="button"
                                        onClick={() => router.flushAll()}
                                    >
                                        <LogOut />
                                        Cerrar sesión
                                    </Link>
                                </Button>
                            </>
                        ) : (
                            <Button asChild>
                                <Link href={home()}>
                                    <House />
                                    Ir al inicio
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
