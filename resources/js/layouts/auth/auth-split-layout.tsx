import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="sm:px-0 relative grid h-dvh flex-col items-center justify-center px-8 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div className="text-white relative hidden h-full flex-col bg-muted p-10 lg:flex dark:border-r">
                <div className="bg-zinc-900 absolute inset-0" />
                <Link
                    href={home()}
                    className="relative z-20 flex items-center text-lg font-medium"
                >
                    <AppLogoIcon className="text-white mr-2 size-8 fill-current" />
                    {name}
                </Link>
            </div>
            <div className="w-full lg:p-8">
                <div className="sm:w-[350px] mx-auto flex w-full flex-col justify-center space-y-6">
                    <Link
                        href={home()}
                        className="relative z-20 flex items-center justify-center lg:hidden"
                    >
                        <AppLogoIcon className="sm:h-12 h-10 fill-current text-black" />
                    </Link>
                    <div className="sm:items-center sm:text-center flex flex-col items-start gap-2 text-left">
                        <h1 className="text-xl font-medium">{title}</h1>
                        <p className="text-sm text-balance text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
