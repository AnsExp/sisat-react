import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, House, SearchX } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, home } from '@/routes';

/**
 * Page shown for every 404: a missing URL or a record that does not exist.
 * It has no layout, so it also works for guests.
 */
export default function NotFound() {
    const { auth, name } = usePage().props;
    const isSignedIn = !!auth?.user;

    return (
        <>
            <Head title="Página no encontrada" />
            <div className="flex min-h-svh flex-col items-center justify-center bg-background p-6">
                <div className="flex w-full max-w-md flex-col items-center gap-8 text-center">
                    <Link
                        href={isSignedIn ? dashboard() : home()}
                        className="flex items-center gap-2 font-medium"
                    >
                        <AppLogoIcon className="size-8 fill-current text-foreground" />
                        <span className="sr-only">{name}</span>
                    </Link>

                    <div className="flex flex-col items-center gap-4">
                        <div className="relative">
                            <span
                                aria-hidden
                                className="text-8xl font-bold tracking-tight text-muted-foreground/20 tabular-nums select-none"
                            >
                                404
                            </span>
                            <SearchX className="absolute top-1/2 left-1/2 size-12 -translate-x-1/2 -translate-y-1/2 text-muted-foreground" />
                        </div>
                        <h1 className="text-2xl font-semibold">
                            Página no encontrada
                        </h1>
                        <p className="text-muted-foreground">
                            La dirección que buscas no existe o el registro fue
                            eliminado. Revisa el enlace o vuelve a una sección
                            conocida.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Button
                            variant="outline"
                            onClick={() => window.history.back()}
                        >
                            <ArrowLeft />
                            Volver atrás
                        </Button>
                        <Button asChild>
                            <Link href={isSignedIn ? dashboard() : home()}>
                                <House />
                                {isSignedIn ? 'Ir al panel' : 'Ir al inicio'}
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}
