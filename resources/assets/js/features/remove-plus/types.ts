export interface RemovePlusSettings {
  remove_plus: boolean
  hide_plus_prompts: boolean
  hide_attribution: boolean
  hide_sponsorship_bar: boolean
}

export interface RemovePlusSettingsPayload extends RemovePlusSettings {
  ui: Record<string, boolean>
}
