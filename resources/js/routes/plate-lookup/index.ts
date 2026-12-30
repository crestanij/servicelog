import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\PlateLookupController::lookup
 * @see app/Http/Controllers/PlateLookupController.php:15
 * @route '/plate-lookup'
 */
export const lookup = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: lookup.url(options),
    method: 'post',
})

lookup.definition = {
    methods: ["post"],
    url: '/plate-lookup',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PlateLookupController::lookup
 * @see app/Http/Controllers/PlateLookupController.php:15
 * @route '/plate-lookup'
 */
lookup.url = (options?: RouteQueryOptions) => {
    return lookup.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PlateLookupController::lookup
 * @see app/Http/Controllers/PlateLookupController.php:15
 * @route '/plate-lookup'
 */
lookup.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: lookup.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\PlateLookupController::lookup
 * @see app/Http/Controllers/PlateLookupController.php:15
 * @route '/plate-lookup'
 */
    const lookupForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: lookup.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\PlateLookupController::lookup
 * @see app/Http/Controllers/PlateLookupController.php:15
 * @route '/plate-lookup'
 */
        lookupForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: lookup.url(options),
            method: 'post',
        })
    
    lookup.form = lookupForm
/**
* @see \App\Http\Controllers\PlateLookupController::parseText
 * @see app/Http/Controllers/PlateLookupController.php:26
 * @route '/plate-lookup/parse-text'
 */
export const parseText = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: parseText.url(options),
    method: 'post',
})

parseText.definition = {
    methods: ["post"],
    url: '/plate-lookup/parse-text',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PlateLookupController::parseText
 * @see app/Http/Controllers/PlateLookupController.php:26
 * @route '/plate-lookup/parse-text'
 */
parseText.url = (options?: RouteQueryOptions) => {
    return parseText.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PlateLookupController::parseText
 * @see app/Http/Controllers/PlateLookupController.php:26
 * @route '/plate-lookup/parse-text'
 */
parseText.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: parseText.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\PlateLookupController::parseText
 * @see app/Http/Controllers/PlateLookupController.php:26
 * @route '/plate-lookup/parse-text'
 */
    const parseTextForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: parseText.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\PlateLookupController::parseText
 * @see app/Http/Controllers/PlateLookupController.php:26
 * @route '/plate-lookup/parse-text'
 */
        parseTextForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: parseText.url(options),
            method: 'post',
        })
    
    parseText.form = parseTextForm
/**
* @see \App\Http\Controllers\PlateLookupController::parseImage
 * @see app/Http/Controllers/PlateLookupController.php:38
 * @route '/plate-lookup/parse-image'
 */
export const parseImage = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: parseImage.url(options),
    method: 'post',
})

parseImage.definition = {
    methods: ["post"],
    url: '/plate-lookup/parse-image',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PlateLookupController::parseImage
 * @see app/Http/Controllers/PlateLookupController.php:38
 * @route '/plate-lookup/parse-image'
 */
parseImage.url = (options?: RouteQueryOptions) => {
    return parseImage.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PlateLookupController::parseImage
 * @see app/Http/Controllers/PlateLookupController.php:38
 * @route '/plate-lookup/parse-image'
 */
parseImage.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: parseImage.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\PlateLookupController::parseImage
 * @see app/Http/Controllers/PlateLookupController.php:38
 * @route '/plate-lookup/parse-image'
 */
    const parseImageForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: parseImage.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\PlateLookupController::parseImage
 * @see app/Http/Controllers/PlateLookupController.php:38
 * @route '/plate-lookup/parse-image'
 */
        parseImageForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: parseImage.url(options),
            method: 'post',
        })
    
    parseImage.form = parseImageForm
const plateLookup = {
    lookup: Object.assign(lookup, lookup),
parseText: Object.assign(parseText, parseText),
parseImage: Object.assign(parseImage, parseImage),
}

export default plateLookup