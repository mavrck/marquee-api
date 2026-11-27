/**
 * Validation messages for one field, in the array form FormKit's `errors` prop takes.
 * With `nested`, messages for child keys count too ("settings.news_source_ids.0").
 */
export function errorsFor(errors: Partial<Record<string, string>>, key: string, nested = false): string[] {
    return Object.entries(errors)
        .filter(([field]) => field === key || (nested && field.startsWith(`${key}.`)))
        .map(([, message]) => message)
        .filter((message): message is string => Boolean(message));
}
