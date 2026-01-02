tailwind.config = {
    darkMode: "class",
    theme: {
        extend: {
            colors: {
                "primary": "#FF6B00",
                "primary-dark": "#CC5600",
                "secondary": "#1F2937",
                "background-light": "#FFFFFF",
                "background-off-white": "#F9FAFB",
                "background-dark": "#111827",
                "background-dark-card": "#1F2937",
                "surface-light": "#F9FAFB",
                "surface-dark": "#1F2937"
            },
            fontFamily: {
                "sans": ["Inter", "sans-serif"],
                "display": ["Inter", "sans-serif"],
                "body": ["Inter", "sans-serif"]
            },
            borderRadius: {
                "DEFAULT": "0.5rem",
                "lg": "0.75rem",
                "xl": "1rem",
                "2xl": "1.5rem",
                "full": "9999px"
            },
            boxShadow: {
                "soft": "0 4px 20px -2px rgba(0, 0, 0, 0.05)",
                "glow": "0 0 15px rgba(255, 107, 0, 0.3)"
            },
            spacing: {
                '128': '32rem',
            },
            animation: {
                'fade-in-up': 'fadeInUp 0.8s ease-out forwards',
                'text-slide': 'textSlide 8s cubic-bezier(0.83, 0, 0.17, 1) infinite',
            },
            keyframes: {
                fadeInUp: {
                    '0%': { opacity: '0', transform: 'translateY(20px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                textSlide: {
                    '0%, 20%': { transform: 'translateY(0%)' },
                    '25%, 45%': { transform: 'translateY(-20%)' },
                    '50%, 70%': { transform: 'translateY(-40%)' },
                    '75%, 95%': { transform: 'translateY(-60%)' },
                    '100%': { transform: 'translateY(-80%)' },
                }
            }
        },
    },
}
