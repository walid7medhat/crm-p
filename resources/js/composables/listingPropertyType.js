/**
 * Listing property types that have no bedrooms/bathrooms: plots, land and offices.
 * Used by the listing create/edit forms, listing cards, property details and the
 * sales offer PDF so they all hide Bedrooms / Bathrooms the same way.
 */
const NO_BEDS_BATHS_KEYWORDS = ['plot', 'land', 'office','building'];

/** @param {string|{name?: string}|null|undefined} propertyType */
export const propertyTypeName = (propertyType) =>
  String((typeof propertyType === 'string' ? propertyType : propertyType?.name) || '').toLowerCase();

/** True when Bedrooms / Bathrooms don't apply to this property type. */
export const hidesBedsBaths = (propertyType) => {
  const name = propertyTypeName(propertyType);
  return !!name && NO_BEDS_BATHS_KEYWORDS.some((kw) => name.includes(kw));
};

/**
 * Plots and land (Residential / Commercial Plots, Industrial / Mixed Used Land).
 * They are sale-only: no Rent purpose, occupancy or rent details.
 */
const PLOT_KEYWORDS = ['plot', 'land'];

/** True when the property type is a plot or land. */
export const isPlotType = (propertyType) => {
  const name = propertyTypeName(propertyType);
  return !!name && PLOT_KEYWORDS.some((kw) => name.includes(kw));
};
