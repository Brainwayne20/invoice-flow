import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children }) {
    return (
        <div className="min-h-screen flex flex-col items-center justify-center bg-gray-100 dark:bg-gray-900 px-4">

            {/* Logo */}
            <div className="mb-6">
                <Link href="/">
                    <ApplicationLogo className="h-16 w-16 text-gray-500 dark:text-gray-400" />
                </Link>
            </div>

            {/* Auth Card */}
            <div className="w-full max-w-md bg-white dark:bg-gray-800 shadow-xl rounded-2xl p-8">

                {children}

            </div>
        </div>
    );
}