export function studentName(student, locale = 'km') {
    if (!student) {
        return '—';
    }

    const khmerName = [
        student.first_name_km,
        student.last_name_km,
    ]
        .filter(Boolean)
        .join(' ')
        .trim();

    const englishName = [
        student.first_name_en,
        student.last_name_en,
    ]
        .filter(Boolean)
        .join(' ')
        .trim();

    // Show the name based on the selected language.
    if (locale === 'km') {
        return khmerName || englishName || student.full_name || '—';
    }

    return englishName || khmerName || student.full_name || '—';
}
