export interface WelcomeMessageVariable {
  name: string
  url: string | null
}

export interface WelcomeMessagePayload {
  body: string | null
  variables: WelcomeMessageVariable[]
}
