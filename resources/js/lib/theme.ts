// Light/dark follows the operating system (M1 step 5). The theme switch in S2 comes later.
export function followSystemTheme(root: HTMLElement = document.documentElement): () => void {
    const query = window.matchMedia('(prefers-color-scheme: dark)');
    const apply = () => root.classList.toggle('dark', query.matches);

    apply();
    query.addEventListener('change', apply);

    return () => query.removeEventListener('change', apply);
}
