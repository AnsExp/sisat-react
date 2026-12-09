/**
 * Age in whole years for a birthday given as YYYY-MM-DD.
 */
export function ageFrom(birthday: string | null): number | null {
    if (!birthday) {
        return null;
    }

    const [year, month, day] = birthday.split('-').map(Number);
    const today = new Date();
    const hasHadBirthdayThisYear =
        today.getMonth() + 1 > month ||
        (today.getMonth() + 1 === month && today.getDate() >= day);

    return today.getFullYear() - year - (hasHadBirthdayThisYear ? 0 : 1);
}
