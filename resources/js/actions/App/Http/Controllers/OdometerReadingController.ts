import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
export const store = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/vehicles/{vehicle}/odometer',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
store.url = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { vehicle: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { vehicle: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    vehicle: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        vehicle: typeof args.vehicle === 'object'
                ? args.vehicle.id
                : args.vehicle,
                }

    return store.definition.url
            .replace('{vehicle}', parsedArgs.vehicle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
store.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
    const storeForm = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
        storeForm.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(args, options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\OdometerReadingController::bulkImport
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
export const bulkImport = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: bulkImport.url(args, options),
    method: 'post',
})

bulkImport.definition = {
    methods: ["post"],
    url: '/vehicles/{vehicle}/odometer/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\OdometerReadingController::bulkImport
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
bulkImport.url = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { vehicle: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { vehicle: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    vehicle: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        vehicle: typeof args.vehicle === 'object'
                ? args.vehicle.id
                : args.vehicle,
                }

    return bulkImport.definition.url
            .replace('{vehicle}', parsedArgs.vehicle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OdometerReadingController::bulkImport
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
bulkImport.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: bulkImport.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\OdometerReadingController::bulkImport
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
    const bulkImportForm = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: bulkImport.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OdometerReadingController::bulkImport
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
        bulkImportForm.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: bulkImport.url(args, options),
            method: 'post',
        })
    
    bulkImport.form = bulkImportForm
/**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
export const destroy = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/odometer/{reading}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
destroy.url = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reading: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { reading: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    reading: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        reading: typeof args.reading === 'object'
                ? args.reading.id
                : args.reading,
                }

    return destroy.definition.url
            .replace('{reading}', parsedArgs.reading.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
destroy.delete = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
    const destroyForm = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
        destroyForm.delete = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const OdometerReadingController = { store, bulkImport, destroy }

export default OdometerReadingController