import Auth from './Auth'
import DashboardController from './DashboardController'
import VehicleController from './VehicleController'
import PlateLookupController from './PlateLookupController'
import OdometerReadingController from './OdometerReadingController'
import ServiceEventController from './ServiceEventController'
import ServiceAttachmentController from './ServiceAttachmentController'
import MaintenanceScheduleController from './MaintenanceScheduleController'
import WorkshopController from './WorkshopController'
import ServiceIngestionController from './ServiceIngestionController'
import Admin from './Admin'
const Controllers = {
    Auth: Object.assign(Auth, Auth),
DashboardController: Object.assign(DashboardController, DashboardController),
VehicleController: Object.assign(VehicleController, VehicleController),
PlateLookupController: Object.assign(PlateLookupController, PlateLookupController),
OdometerReadingController: Object.assign(OdometerReadingController, OdometerReadingController),
ServiceEventController: Object.assign(ServiceEventController, ServiceEventController),
ServiceAttachmentController: Object.assign(ServiceAttachmentController, ServiceAttachmentController),
MaintenanceScheduleController: Object.assign(MaintenanceScheduleController, MaintenanceScheduleController),
WorkshopController: Object.assign(WorkshopController, WorkshopController),
ServiceIngestionController: Object.assign(ServiceIngestionController, ServiceIngestionController),
Admin: Object.assign(Admin, Admin),
}

export default Controllers