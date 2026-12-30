import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ServiceAttachmentController::store
 * @see app/Http/Controllers/ServiceAttachmentController.php:20
 * @route '/service-events/{serviceEvent}/attachments'
 */
export const store = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/service-events/{serviceEvent}/attachments',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ServiceAttachmentController::store
 * @see app/Http/Controllers/ServiceAttachmentController.php:20
 * @route '/service-events/{serviceEvent}/attachments'
 */
store.url = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { serviceEvent: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { serviceEvent: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    serviceEvent: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        serviceEvent: typeof args.serviceEvent === 'object'
                ? args.serviceEvent.id
                : args.serviceEvent,
                }

    return store.definition.url
            .replace('{serviceEvent}', parsedArgs.serviceEvent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceAttachmentController::store
 * @see app/Http/Controllers/ServiceAttachmentController.php:20
 * @route '/service-events/{serviceEvent}/attachments'
 */
store.post = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ServiceAttachmentController::store
 * @see app/Http/Controllers/ServiceAttachmentController.php:20
 * @route '/service-events/{serviceEvent}/attachments'
 */
    const storeForm = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceAttachmentController::store
 * @see app/Http/Controllers/ServiceAttachmentController.php:20
 * @route '/service-events/{serviceEvent}/attachments'
 */
        storeForm.post = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(args, options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
export const show = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/attachments/{attachment}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
show.url = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attachment: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { attachment: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    attachment: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        attachment: typeof args.attachment === 'object'
                ? args.attachment.id
                : args.attachment,
                }

    return show.definition.url
            .replace('{attachment}', parsedArgs.attachment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
show.get = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
show.head = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
    const showForm = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
        showForm.get = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceAttachmentController::show
 * @see app/Http/Controllers/ServiceAttachmentController.php:42
 * @route '/attachments/{attachment}'
 */
        showForm.head = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
/**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
export const thumbnail = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: thumbnail.url(args, options),
    method: 'get',
})

thumbnail.definition = {
    methods: ["get","head"],
    url: '/attachments/{attachment}/thumbnail',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
thumbnail.url = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attachment: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { attachment: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    attachment: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        attachment: typeof args.attachment === 'object'
                ? args.attachment.id
                : args.attachment,
                }

    return thumbnail.definition.url
            .replace('{attachment}', parsedArgs.attachment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
thumbnail.get = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: thumbnail.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
thumbnail.head = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: thumbnail.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
    const thumbnailForm = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: thumbnail.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
        thumbnailForm.get = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: thumbnail.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceAttachmentController::thumbnail
 * @see app/Http/Controllers/ServiceAttachmentController.php:53
 * @route '/attachments/{attachment}/thumbnail'
 */
        thumbnailForm.head = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: thumbnail.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    thumbnail.form = thumbnailForm
/**
* @see \App\Http\Controllers\ServiceAttachmentController::destroy
 * @see app/Http/Controllers/ServiceAttachmentController.php:66
 * @route '/attachments/{attachment}'
 */
export const destroy = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/attachments/{attachment}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ServiceAttachmentController::destroy
 * @see app/Http/Controllers/ServiceAttachmentController.php:66
 * @route '/attachments/{attachment}'
 */
destroy.url = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attachment: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { attachment: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    attachment: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        attachment: typeof args.attachment === 'object'
                ? args.attachment.id
                : args.attachment,
                }

    return destroy.definition.url
            .replace('{attachment}', parsedArgs.attachment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceAttachmentController::destroy
 * @see app/Http/Controllers/ServiceAttachmentController.php:66
 * @route '/attachments/{attachment}'
 */
destroy.delete = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ServiceAttachmentController::destroy
 * @see app/Http/Controllers/ServiceAttachmentController.php:66
 * @route '/attachments/{attachment}'
 */
    const destroyForm = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceAttachmentController::destroy
 * @see app/Http/Controllers/ServiceAttachmentController.php:66
 * @route '/attachments/{attachment}'
 */
        destroyForm.delete = (args: { attachment: number | { id: number } } | [attachment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const attachments = {
    store: Object.assign(store, store),
show: Object.assign(show, show),
thumbnail: Object.assign(thumbnail, thumbnail),
destroy: Object.assign(destroy, destroy),
}

export default attachments