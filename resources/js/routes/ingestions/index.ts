import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/ingestions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceIngestionController::index
 * @see app/Http/Controllers/ServiceIngestionController.php:30
 * @route '/ingestions'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
/**
* @see \App\Http\Controllers\ServiceIngestionController::store
 * @see app/Http/Controllers/ServiceIngestionController.php:62
 * @route '/ingestions'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/ingestions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::store
 * @see app/Http/Controllers/ServiceIngestionController.php:62
 * @route '/ingestions'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::store
 * @see app/Http/Controllers/ServiceIngestionController.php:62
 * @route '/ingestions'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::store
 * @see app/Http/Controllers/ServiceIngestionController.php:62
 * @route '/ingestions'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::store
 * @see app/Http/Controllers/ServiceIngestionController.php:62
 * @route '/ingestions'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
export const show = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/ingestions/{ingestion}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
show.url = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ingestion: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { ingestion: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    ingestion: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        ingestion: typeof args.ingestion === 'object'
                ? args.ingestion.id
                : args.ingestion,
                }

    return show.definition.url
            .replace('{ingestion}', parsedArgs.ingestion.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
show.get = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
show.head = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
    const showForm = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
        showForm.get = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceIngestionController::show
 * @see app/Http/Controllers/ServiceIngestionController.php:104
 * @route '/ingestions/{ingestion}'
 */
        showForm.head = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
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
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
export const poll = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: poll.url(args, options),
    method: 'get',
})

poll.definition = {
    methods: ["get","head"],
    url: '/ingestions/{ingestion}/poll',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
poll.url = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ingestion: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { ingestion: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    ingestion: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        ingestion: typeof args.ingestion === 'object'
                ? args.ingestion.id
                : args.ingestion,
                }

    return poll.definition.url
            .replace('{ingestion}', parsedArgs.ingestion.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
poll.get = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: poll.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
poll.head = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: poll.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
    const pollForm = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: poll.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
        pollForm.get = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: poll.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceIngestionController::poll
 * @see app/Http/Controllers/ServiceIngestionController.php:132
 * @route '/ingestions/{ingestion}/poll'
 */
        pollForm.head = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: poll.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    poll.form = pollForm
/**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
export const sourceFile = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sourceFile.url(args, options),
    method: 'get',
})

sourceFile.definition = {
    methods: ["get","head"],
    url: '/ingestions/{ingestion}/files/{index}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
sourceFile.url = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
                    ingestion: args[0],
                    index: args[1],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        ingestion: typeof args.ingestion === 'object'
                ? args.ingestion.id
                : args.ingestion,
                                index: args.index,
                }

    return sourceFile.definition.url
            .replace('{ingestion}', parsedArgs.ingestion.toString())
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
sourceFile.get = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sourceFile.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
sourceFile.head = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sourceFile.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
    const sourceFileForm = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: sourceFile.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
        sourceFileForm.get = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: sourceFile.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceIngestionController::sourceFile
 * @see app/Http/Controllers/ServiceIngestionController.php:144
 * @route '/ingestions/{ingestion}/files/{index}'
 */
        sourceFileForm.head = (args: { ingestion: number | { id: number }, index: string | number } | [ingestion: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: sourceFile.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    sourceFile.form = sourceFileForm
/**
* @see \App\Http\Controllers\ServiceIngestionController::retry
 * @see app/Http/Controllers/ServiceIngestionController.php:156
 * @route '/ingestions/{ingestion}/retry'
 */
export const retry = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry.url(args, options),
    method: 'post',
})

retry.definition = {
    methods: ["post"],
    url: '/ingestions/{ingestion}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::retry
 * @see app/Http/Controllers/ServiceIngestionController.php:156
 * @route '/ingestions/{ingestion}/retry'
 */
retry.url = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ingestion: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { ingestion: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    ingestion: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        ingestion: typeof args.ingestion === 'object'
                ? args.ingestion.id
                : args.ingestion,
                }

    return retry.definition.url
            .replace('{ingestion}', parsedArgs.ingestion.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::retry
 * @see app/Http/Controllers/ServiceIngestionController.php:156
 * @route '/ingestions/{ingestion}/retry'
 */
retry.post = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::retry
 * @see app/Http/Controllers/ServiceIngestionController.php:156
 * @route '/ingestions/{ingestion}/retry'
 */
    const retryForm = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: retry.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::retry
 * @see app/Http/Controllers/ServiceIngestionController.php:156
 * @route '/ingestions/{ingestion}/retry'
 */
        retryForm.post = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: retry.url(args, options),
            method: 'post',
        })
    
    retry.form = retryForm
/**
* @see \App\Http\Controllers\ServiceIngestionController::commit
 * @see app/Http/Controllers/ServiceIngestionController.php:169
 * @route '/ingestions/{ingestion}/commit'
 */
export const commit = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: commit.url(args, options),
    method: 'post',
})

commit.definition = {
    methods: ["post"],
    url: '/ingestions/{ingestion}/commit',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::commit
 * @see app/Http/Controllers/ServiceIngestionController.php:169
 * @route '/ingestions/{ingestion}/commit'
 */
commit.url = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ingestion: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { ingestion: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    ingestion: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        ingestion: typeof args.ingestion === 'object'
                ? args.ingestion.id
                : args.ingestion,
                }

    return commit.definition.url
            .replace('{ingestion}', parsedArgs.ingestion.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::commit
 * @see app/Http/Controllers/ServiceIngestionController.php:169
 * @route '/ingestions/{ingestion}/commit'
 */
commit.post = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: commit.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::commit
 * @see app/Http/Controllers/ServiceIngestionController.php:169
 * @route '/ingestions/{ingestion}/commit'
 */
    const commitForm = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: commit.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::commit
 * @see app/Http/Controllers/ServiceIngestionController.php:169
 * @route '/ingestions/{ingestion}/commit'
 */
        commitForm.post = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: commit.url(args, options),
            method: 'post',
        })
    
    commit.form = commitForm
/**
* @see \App\Http\Controllers\ServiceIngestionController::destroy
 * @see app/Http/Controllers/ServiceIngestionController.php:316
 * @route '/ingestions/{ingestion}'
 */
export const destroy = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/ingestions/{ingestion}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ServiceIngestionController::destroy
 * @see app/Http/Controllers/ServiceIngestionController.php:316
 * @route '/ingestions/{ingestion}'
 */
destroy.url = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ingestion: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { ingestion: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    ingestion: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        ingestion: typeof args.ingestion === 'object'
                ? args.ingestion.id
                : args.ingestion,
                }

    return destroy.definition.url
            .replace('{ingestion}', parsedArgs.ingestion.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceIngestionController::destroy
 * @see app/Http/Controllers/ServiceIngestionController.php:316
 * @route '/ingestions/{ingestion}'
 */
destroy.delete = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ServiceIngestionController::destroy
 * @see app/Http/Controllers/ServiceIngestionController.php:316
 * @route '/ingestions/{ingestion}'
 */
    const destroyForm = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceIngestionController::destroy
 * @see app/Http/Controllers/ServiceIngestionController.php:316
 * @route '/ingestions/{ingestion}'
 */
        destroyForm.delete = (args: { ingestion: number | { id: number } } | [ingestion: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const ingestions = {
    index: Object.assign(index, index),
store: Object.assign(store, store),
show: Object.assign(show, show),
poll: Object.assign(poll, poll),
sourceFile: Object.assign(sourceFile, sourceFile),
retry: Object.assign(retry, retry),
commit: Object.assign(commit, commit),
destroy: Object.assign(destroy, destroy),
}

export default ingestions