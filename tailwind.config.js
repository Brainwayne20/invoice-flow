import defaultTheme from "tailwindcss/defaultTheme";

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.jsx",
        "./resources/**/*.vue",
    ],

    darkMode: "class",

    theme: {
        extend: {
            fontFamily: {
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
            },

            colors: {
                brand: {
                    50: "#eefaf9",
                    100: "#d5f3f0",
                    200: "#aee7e1",
                    300: "#7ad7cd",
                    400: "#45c2b5",
                    500: "#0ea5a4",
                    600: "#0b8f8e",
                    700: "#087474",
                    800: "#065b5b",
                    900: "#044747",
                },
            },
        },
    },

    plugins: [],
};