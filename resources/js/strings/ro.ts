// Central UI strings (Romanian, with diacritics: ș and ț with comma). All user-facing text lives here.
export const ro = {
    app: {
        name: 'Rămas',
    },

    common: {
        back: 'Înapoi',
        backToLogin: 'Înapoi la autentificare',
        retry: 'Încearcă din nou',
        loading: 'Se încarcă…',
        showPassword: 'Arată parola',
        hidePassword: 'Ascunde parola',
        genericError: 'A apărut o eroare. Încearcă din nou.',
        loadingList: 'Se încarcă lista…',
        networkError: 'Nu ne-am putut conecta. Verifică internetul și încearcă din nou.',
    },

    fields: {
        name: 'Nume',
        email: 'Email',
        password: 'Parolă',
        newPassword: 'Parolă nouă',
    },

    validation: {
        required: 'Câmpul este obligatoriu.',
        email: 'Scrie o adresă de email validă.',
        passwordMin: 'Parola trebuie să aibă cel puțin 10 caractere.',
        passwordTooLong: 'Parola este prea lungă.',
        nameTooLong: 'Numele poate avea cel mult 255 de caractere.',
        terms: 'Trebuie să accepți Termenii și Politica de confidențialitate.',
    },

    passwordMeter: {
        met: 'minim 10 caractere ✓',
        // "încă 3 caractere până la minimum 10"
        remaining: (count: number) =>
            count === 1 ? 'încă 1 caracter până la minimum 10' : `încă ${count} caractere până la minimum 10`,
    },

    auth: {
        login: {
            tagline: 'Știi exact cât îți rămâne după salariu.',
            subtitle: 'Chirie, rate, abonamente și economii scăzute din prima zi a ciclului.',
            forgot: 'Ai uitat parola?',
            submit: 'Intră în cont',
            noAccount: 'Nu ai cont?',
            createOne: 'Creează unul',
            verified: {
                ok: 'Emailul a fost confirmat. Te poți autentifica.',
                expired: 'Linkul de confirmare a expirat. Autentifică-te și îți trimitem altul.',
                invalid: 'Linkul de confirmare nu este valid. Autentifică-te și îți trimitem altul.',
            },
            passwordReset: 'Parola a fost schimbată. Te poți autentifica cu parola nouă.',
        },
        register: {
            title: 'Creează-ți contul',
            subtitle: 'Durează un minut. Datele tale sunt găzduite în UE.',
            termsPrefix: 'Sunt de acord cu ',
            terms: 'Termenii',
            termsJoin: ' și ',
            privacy: 'Politica de confidențialitate',
            termsSuffix: '.',
            submit: 'Creează contul',
        },
        verify: {
            title: 'Verifică-ți emailul',
            sentTo: 'Ți-am trimis un link de confirmare la',
            sentToUnknown: 'Ți-am trimis un link de confirmare pe email.',
            spam: 'Nu-l găsești? Uită-te și în Spam.',
            resend: 'Retrimite emailul',
            // "Retrimite emailul în 0:42"
            resendIn: (time: string) => `Retrimite emailul în ${time}`,
            resent: 'Ți-am trimis un link nou.',
            wrongAddress: 'Am greșit adresa',
            logout: 'Ieși din cont',
            logoutFailed: 'Nu te-am putut deconecta. Încearcă din nou.',
        },
        forgot: {
            title: 'Ai uitat parola?',
            subtitle: 'Scrie emailul contului și îți trimitem un link pentru o parolă nouă.',
            submit: 'Trimite linkul',
            sent: 'Dacă există un cont cu acest email, ți-am trimis un link pentru resetarea parolei.',
        },
        reset: {
            title: 'Setează o parolă nouă',
            forAccount: (email: string) => `Pentru contul ${email}`,
            submit: 'Salvează parola',
            invalidLink: 'Linkul de resetare nu este complet. Cere unul nou.',
            requestNew: 'Cere un link nou',
        },
    },

    nav: {
        main: 'Navigare principală',
        home: 'Acasă',
        transactions: 'Tranzacții',
        add: 'Adaugă',
        addLong: '+ Adaugă',
        inbox: 'De confirmat',
        more: 'Mai mult',
        debts: 'Datorii',
        forecast: 'Prognoză',
        reports: 'Rapoarte',
        import: 'Import',
        recurring: 'Recurențe',
        account: 'Contul tău',
    },

    more: {
        title: 'Mai mult',
        recurring: 'Recurențe',
        debts: 'Datorii',
        forecast: 'Prognoză',
        reports: 'Rapoarte',
        import: 'Import extras',
        accounts: 'Conturi',
        categories: 'Categorii',
        rules: 'Reguli de categorizare',
        settings: 'Setări',
        privacy: 'Date și confidențialitate',
        logout: 'Deconectare',
        logoutFailed: 'Nu te-am putut deconecta. Încearcă din nou.',
    },

    settings: {
        title: 'Setări',
        cycleSection: 'Ciclu',
        salaryDay: 'Ziua salariului',
        cycleMode: 'Tip ciclu',
        cycleModes: {
            salary: 'De la salariu la salariu',
            calendar: 'Luna calendaristică',
        },
        includeCarryover: 'Include ce a rămas din ciclul anterior',
        // R in docs/domeniu.md §8: opening balances + what is left from earlier cycles. The mockup also shows
        // the current amount ("acum 420,00 lei"); it comes with the cycle summary (M4).
        includeCarryoverHint: 'Soldurile și ce a rămas din ciclurile anterioare se adaugă la „Disponibil acum”.',
        timezone: 'Fus orar',
        saved: 'Setarea a fost salvată.',
        saveFailed: 'Nu am putut salva setarea. Încearcă din nou.',
    },

    accounts: {
        title: 'Conturi',
        add: '+ Adaugă',
        newTitle: 'Cont nou',
        editSection: (name: string) => `Editează: ${name}`,
        archivedSection: 'Arhivate',
        restore: 'Restaurează',
        empty: 'Nu ai încă niciun cont. Adaugă primul cont ca să-ți urmărești banii.',
        emptyAction: 'Adaugă un cont',
        loadFailed: 'Nu am putut încărca conturile.',
        fields: {
            name: 'Nume',
            type: 'Tip',
            currency: 'Monedă',
            balance: 'Sold actual',
        },
        namePlaceholder: 'ex. Card salariu',
        types: {
            current: 'Curent',
            cash: 'Cash',
            savings: 'Economii',
            credit_card: 'Card de credit',
        },
        currencyLocked: (currency: string) => `${currency} · nu se mai poate schimba`,
        balanceHint: 'Cât ai acum în cont. Soldul se actualizează apoi din tranzacții.',
        create: 'Salvează contul',
        save: 'Salvează',
        saved: 'Contul a fost salvat.',
        archive: 'Arhivează contul',
        archiveHint: 'Contul arhivat nu mai apare la adăugare. Istoricul rămâne.',
        delete: 'Șterge contul',
        confirmDelete: 'Confirmă ștergerea',
        deleteHint: 'Contul nu are tranzacții, deci poate fi șters definitiv.',
        notFound: 'Contul nu există sau nu mai e disponibil.',
        invalidBalance: 'Scrie soldul, de exemplu 1.234,56.',
    },

    categories: {
        title: 'Categorii',
        add: '+ Nouă',
        newTitle: 'Categorie nouă',
        editTitle: 'Editează categoria',
        tabs: {
            income: 'Venituri',
            expense: 'Cheltuieli',
        },
        archivedSection: 'Arhivate',
        restore: 'Restaurează',
        empty: 'Nu ai categorii de acest tip.',
        loadFailed: 'Nu am putut încărca categoriile.',
        fields: {
            name: 'Nume',
            kind: 'Tip',
            icon: 'Iconiță',
            color: 'Culoare',
        },
        namePlaceholder: 'ex. Sport',
        chooseIcon: (name: string) => `Alege iconița ${name}`,
        chooseColor: (color: string) => `Alege culoarea ${color}`,
        create: 'Salvează categoria',
        save: 'Salvează',
        archive: 'Arhivează categoria',
        archiveHint: 'Categoria arhivată nu mai apare la adăugare. Tranzacțiile vechi o păstrează.',
        delete: 'Șterge categoria',
        confirmDelete: 'Confirmă ștergerea',
        deleteHint: 'Categoria nu e folosită, deci poate fi ștearsă definitiv.',
        notFound: 'Categoria nu există sau nu mai e disponibilă.',
    },

    legal: {
        terms: 'Termeni și condiții',
        privacy: 'Politica de confidențialitate',
    },

    comingSoon: {
        title: 'În curând',
        body: 'Lucrăm la această secțiune. O vei găsi aici într-o versiune următoare.',
        back: 'Înapoi',
    },
} as const;
