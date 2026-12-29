ALTER TABLE services
    ADD COLUMN key_activities JSON NULL AFTER description,
    ADD COLUMN customer_benefits JSON NULL AFTER key_activities;

UPDATE services
SET
    description = 'Building work for residential and commercial projects, organized around the agreed scope, site conditions and project information. The service can cover coordination of construction stages from site preparation through structural, masonry and finishing work, as defined for each project.',
    key_activities = JSON_ARRAY(
        'Review the agreed scope, site conditions and available project information.',
        'Coordinate the construction stages included in the agreed work.',
        'Carry out building tasks across the specified structural, masonry and finishing stages.',
        'Discuss site questions and scope changes with the client.'
    ),
    customer_benefits = JSON_ARRAY(
        'A coordinated approach to the parts of the build included in your brief.',
        'Work planned around your project requirements and site conditions.',
        'Clear conversations about progress and potential scope changes.'
    )
WHERE slug = 'building-construction';

UPDATE services
SET
    description = 'Foundation and structural works undertaken to the project information, specified materials and responsible technical direction provided for the build, where applicable. The work scope is clarified before starting, with design and technical approvals remaining with the professionals appointed for the project where required.',
    key_activities = JSON_ARRAY(
        'Review available project information and clarify the agreed foundation or structural scope.',
        'Prepare excavation, formwork or reinforcement for included works as specified.',
        'Carry out foundation and structural tasks identified in the project scope.',
        'Raise site conditions and technical questions with the client or responsible professional.'
    ),
    customer_benefits = JSON_ARRAY(
        'Structural work discussed against project-specific information and requirements.',
        'Clear communication about site conditions that may affect the agreed scope.',
        'Coordination of included foundation and structural activities with related work stages.'
    )
WHERE slug = 'foundations-structural-works';

UPDATE services
SET
    description = 'Masonry and blockwork services for walls, partitions and other elements included in a new build, extension or repair. The work is organized around the agreed layout, materials and finish for the project.',
    key_activities = JSON_ARRAY(
        'Prepare work areas and set out masonry elements against the agreed project information.',
        'Lay blocks or bricks for walls, partitions and other included elements.',
        'Complete joints, edges and related masonry details as specified.',
        'Discuss material, layout or site questions before they affect the agreed work.'
    ),
    customer_benefits = JSON_ARRAY(
        'Masonry tasks scoped to the layout and needs of your project.',
        'A clear understanding of the included wall, partition and repair work.',
        'Coordination with connected construction stages and finishing work.'
    )
WHERE slug = 'masonry-blockwork';

UPDATE services
SET
    description = 'Renovation, alteration and extension work planned around the existing building, the areas involved and the client''s priorities. The agreed scope identifies the work to be carried out and any known constraints before the work proceeds.',
    key_activities = JSON_ARRAY(
        'Discuss the existing space, intended changes and priority areas.',
        'Agree which repairs, alterations or extension tasks are included.',
        'Coordinate construction work with the existing building and occupied areas as agreed.',
        'Communicate discoveries or scope questions that arise during the work.'
    ),
    customer_benefits = JSON_ARRAY(
        'A scope shaped around the existing space and your intended improvements.',
        'Clear discussion of included work and changes before proceeding.',
        'Construction support coordinated with the practical needs of the property.'
    )
WHERE slug = 'renovations-extensions';

UPDATE services
SET
    description = 'Terrazzo installation and finishing for construction and renovation projects. Preparation, material selection and the finish are discussed against the surface condition and requirements of the space.',
    key_activities = JSON_ARRAY(
        'Review the work area and discuss the specified terrazzo finish.',
        'Prepare the substrate for the terrazzo work included in the project.',
        'Install, finish or polish terrazzo surfaces as agreed.',
        'Complete the work-area clean-up and handover for the finished surface.'
    ),
    customer_benefits = JSON_ARRAY(
        'Finishing choices discussed in relation to the space and project scope.',
        'A clearly defined sequence from surface preparation through finishing.',
        'Terrazzo work coordinated with other floor and finishing activities.'
    )
WHERE slug = 'terrazzo-works';

UPDATE services
SET
    description = 'Interior and exterior painting for new construction, renovation and maintenance work. Surface preparation, paint selection and application are planned around the surface condition, location and finish agreed for the project.',
    key_activities = JSON_ARRAY(
        'Review surfaces and clarify the required preparation and finish.',
        'Protect adjacent areas and prepare surfaces included in the work.',
        'Apply specified primer and paint coats to the agreed areas.',
        'Check completed surfaces and discuss any touch-ups within the agreed scope.'
    ),
    customer_benefits = JSON_ARRAY(
        'Preparation and finish selected to suit the project requirements.',
        'Clear identification of the rooms, surfaces or exterior areas included.',
        'Painting coordinated with other renovation and finishing work.'
    )
WHERE slug = 'painting';

UPDATE services
SET
    description = 'Slab construction carried out to the project dimensions, drawings and specifications provided for the work. The agreed scope may cover preparation, formwork, reinforcement, concrete placement and finishing as required for the project.',
    key_activities = JSON_ARRAY(
        'Review the slab area, dimensions and available project information.',
        'Prepare the base, formwork and reinforcement for the included slab work.',
        'Coordinate concrete placement and surface finishing as specified.',
        'Discuss curing, access and the next work stage with the client.'
    ),
    customer_benefits = JSON_ARRAY(
        'Slab activities coordinated around project drawings and site requirements.',
        'A defined scope for preparation, placement and finishing tasks.',
        'Clear communication about sequencing and access to the work area.'
    )
WHERE slug = 'slab-construction';

UPDATE services
SET
    description = 'Construction labour support arranged for tasks and work stages identified by the client. The number of workers, duties, timing and coordination arrangements are discussed and agreed to match the project requirements.',
    key_activities = JSON_ARRAY(
        'Discuss the tasks, timing and work areas that need labour support.',
        'Agree the duties and coordination arrangements for the requested work.',
        'Provide labour support for the agreed construction activities.',
        'Communicate changes to work priorities or site requirements.'
    ),
    customer_benefits = JSON_ARRAY(
        'Labour support requested for specific project tasks and stages.',
        'Clear discussion of duties, timing and coordination before work starts.',
        'Support that can be arranged around the project''s changing work sequence.'
    )
WHERE slug = 'construction-labour-supply';
