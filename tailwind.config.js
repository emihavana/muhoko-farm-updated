import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['class'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts,jsx,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Instrument Sans', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                lg: 'var(--radius)',
                md: 'calc(var(--radius) - 2px)',
                sm: 'calc(var(--radius) - 4px)',
            },
            colors: {
                farm: {
                    primary: '#105cc6',
                    dark: '#212529',
                    page: '#f8f9fa',
                    success: '#198754',
                    danger: '#dc3545',
                    warning: '#ffc107',
                    info: '#0dcaf0',
                    secondary: '#6c757d',
                    orange: '#fd7e14',
                },
                // Finance page section headers (bg-blue-700) and table header (bg-blue-600)
                blue: {
                    600: '#2169cf',
                    700: '#105cc6',
                },
                slate: {
                    50: '#f8f9fa',
                    100: '#f8f9fa',
                    200: '#f8f9fa',
                    300: '#6c757d',
                    400: '#6c757d',
                    500: '#6c757d',
                    600: '#6c757d',
                    700: '#212529',
                    800: '#212529',
                    900: '#212529',
                },
                neutral: {
                    100: '#f8f9fa',
                    200: '#f8f9fa',
                    300: '#6c757d',
                    400: '#6c757d',
                    500: '#6c757d',
                    600: '#6c757d',
                    700: '#212529',
                    800: '#212529',
                    900: '#212529',
                },
                zinc: {
                    900: '#212529',
                },
                emerald: {
                    50: '#ffffff',
                    100: '#198754',
                    200: '#198754',
                    300: '#198754',
                    500: '#198754',
                    600: '#198754',
                    700: '#198754',
                    800: '#198754',
                    900: '#212529',
                },
                green: {
                    600: '#198754',
                },
                rose: {
                    50: '#ffffff',
                    500: '#dc3545',
                    600: '#dc3545',
                    700: '#dc3545',
                    800: '#dc3545',
                    900: '#212529',
                },
                red: {
                    50: '#ffffff',
                    100: '#dc3545',
                    200: '#dc3545',
                    500: '#dc3545',
                    600: '#dc3545',
                    700: '#dc3545',
                },
                amber: {
                    50: '#ffc107',
                    100: '#ffc107',
                    300: '#ffc107',
                    500: '#ffc107',
                    600: '#ffc107',
                    700: '#212529',
                    800: '#212529',
                },
                indigo: {
                    50: '#ffffff',
                    500: '#105cc6',
                    600: '#105cc6',
                    700: '#212529',
                },
                sky: {
                    50: '#0dcaf0',
                    100: '#0dcaf0',
                    500: '#0dcaf0',
                    600: '#212529',
                    700: '#212529',
                    800: '#212529',
                },
                cyan: {
                    500: '#0dcaf0',
                },
                teal: {
                    500: '#0dcaf0',
                },
                orange: {
                    50: '#fd7e14',
                    500: '#fd7e14',
                    700: '#212529',
                },
                violet: {
                    50: '#ffc107',
                    600: '#212529',
                    700: '#212529',
                },
                black: '#212529',
                background: 'hsl(var(--background))',
                foreground: 'hsl(var(--foreground))',
                card: {
                    DEFAULT: 'hsl(var(--card))',
                    foreground: 'hsl(var(--card-foreground))',
                },
                popover: {
                    DEFAULT: 'hsl(var(--popover))',
                    foreground: 'hsl(var(--popover-foreground))',
                },
                primary: {
                    DEFAULT: 'hsl(var(--primary))',
                    foreground: 'hsl(var(--primary-foreground))',
                },
                secondary: {
                    DEFAULT: 'hsl(var(--secondary))',
                    foreground: 'hsl(var(--secondary-foreground))',
                },
                muted: {
                    DEFAULT: 'hsl(var(--muted))',
                    foreground: 'hsl(var(--muted-foreground))',
                },
                accent: {
                    DEFAULT: 'hsl(var(--accent))',
                    foreground: 'hsl(var(--accent-foreground))',
                },
                destructive: {
                    DEFAULT: 'hsl(var(--destructive))',
                    foreground: 'hsl(var(--destructive-foreground))',
                },
                border: 'hsl(var(--border))',
                input: 'hsl(var(--input))',
                ring: 'hsl(var(--ring))',
                chart: {
                    1: 'hsl(var(--chart-1))',
                    2: 'hsl(var(--chart-2))',
                    3: 'hsl(var(--chart-3))',
                    4: 'hsl(var(--chart-4))',
                    5: 'hsl(var(--chart-5))',
                },
                sidebar: {
                    DEFAULT: 'hsl(var(--sidebar-background))',
                    foreground: 'hsl(var(--sidebar-foreground))',
                    primary: 'hsl(var(--sidebar-primary))',
                    'primary-foreground': 'hsl(var(--sidebar-primary-foreground))',
                    accent: 'hsl(var(--sidebar-accent))',
                    'accent-foreground': 'hsl(var(--sidebar-accent-foreground))',
                    border: 'hsl(var(--sidebar-border))',
                    ring: 'hsl(var(--sidebar-ring))',
                },
            },
        },
    },
    plugins: [require('tailwindcss-animate')],
};