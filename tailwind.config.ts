import type { Config } from "tailwindcss";

const config: Config = {
  content: ["./app/**/*.{ts,tsx}", "./components/**/*.{ts,tsx}"],
  theme: {
    extend: {
      colors: {
        sea: {
          50: "#eff8fb",
          100: "#d6ecf3",
          200: "#aedae8",
          300: "#7ec0d6",
          400: "#4ea1bf",
          500: "#3585a6",
          600: "#2a6c8a",
          700: "#235770",
          800: "#1f475c",
          900: "#1c3c4e",
        },
      },
      fontFamily: {
        sans: ["system-ui", "-apple-system", "Segoe UI", "Roboto", "sans-serif"],
      },
    },
  },
  plugins: [],
};

export default config;
