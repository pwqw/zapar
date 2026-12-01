export const legalLinksBlockSubmission = (configuration: ConsentConfiguration | null) =>
  Boolean(configuration && !configuration.configured)
