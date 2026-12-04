import api from '@/plugins/axios'

// The listings grid only sends each card's main photo plus `total_images`, to stay fast.
// The rest of a card's photos are fetched the first time someone browses them
// (arrow click on desktop, touch on the phone photo), once per listing per page load.
// The listing endpoint is cached on the server and is the same one the details page uses.

export const MAX_CARD_PHOTOS = 10

const cache = new Map()

export const photoSrc = (item) => (typeof item === 'string' ? item : (item?.image_url_final || item?.image_url || item?.url || ''))

/** Photos already on the card payload: main photo first, then any gallery images sent. */
export const initialListingPhotos = (property) => {
  const list = [photoSrc(property?.main_image), ...(Array.isArray(property?.gallery_images) ? property.gallery_images.map(photoSrc) : [])]
  return [...new Set(list.filter(Boolean))]
}

/** How many photos the listing has (the grid sends a count; the main photo is part of it). */
export const listingPhotoTotal = (property) =>
  Math.min(MAX_CARD_PHOTOS, Math.max(Number(property?.total_images) || 0, initialListingPhotos(property).length))

/** Resolves to the listing's gallery photo URLs. */
export const fetchListingPhotos = (id) => {
  const key = String(id)
  if (!cache.has(key)) {
    const request = api.get(`/listings/properties/${key}`)
      .then((response) => {
        const gallery = response?.data?.data?.gallery_images
        return Array.isArray(gallery) ? gallery.map(photoSrc).filter(Boolean) : []
      })
      .catch((error) => {
        cache.delete(key)
        throw error
      })
    cache.set(key, request)
  }
  return cache.get(key)
}

/** Main photo + gallery, without duplicates, capped for the card. */
export const mergeListingPhotos = (property, gallery = []) =>
  [...new Set([...initialListingPhotos(property), ...gallery])].slice(0, MAX_CARD_PHOTOS)
